#!/bin/bash
set -eo pipefail

# Integration tests for search_api_pantheon on a Pantheon multidev environment.
# Test order follows module docs: schema post first, then generate content, then verify.
# Reads TERMINUS_SITE, MULTIDEV_ENV, and SOLR_VERSION from environment (set by ci.yml).

if [[ -z "$TERMINUS_SITE" || -z "$MULTIDEV_ENV" ]]; then
  echo "::error::TERMINUS_SITE and MULTIDEV_ENV must be set."
  exit 1
fi

SITE_ENV="${TERMINUS_SITE}.${MULTIDEV_ENV}"
FAILED=0

# The contrib Search API module (drupal.org/project/search_api) has not ported its Drush commands to Drush 15 (dr) yet, so count and index through its PHP API until it does.
tracked_items() {
  terminus drush "$SITE_ENV" -- ev "echo 'TRACKED=' . \Drupal\search_api\Entity\Index::load('primary')->getTrackerInstance()->getTotalItemsCount() . PHP_EOL;" | sed -n 's/^TRACKED=//p'
}

# Solr may not be immediately available after multidev creation/code push.
# Poll until the select query returns results (up to ~2.5 minutes).
echo "::group::Wait for Solr readiness"
for i in $(seq 1 10); do
  if terminus drush "$SITE_ENV" -- search-api-pantheon:select '*' 2>/dev/null | grep -q numFound; then
    echo "Solr ready (attempt $i)"
    break
  fi
  if [ "$i" -eq 10 ]; then
    echo "::error::Solr not ready after 10 attempts"
    exit 1
  fi
  echo "Solr not ready yet, waiting 15s... (attempt $i)"
  sleep 15
done
echo "::endgroup::"

# Post the Solr schema config set. Must happen before content generation,
# otherwise Solr may be busy indexing with the wrong schema.
# The module retries transient 502s/timeouts internally (SITE-5775).
echo "::group::Test schema post"
SOLR_VER="${SOLR_VERSION:-8}"
SCHEMA_PATH="/code/web/modules/contrib/search_api_solr/jump-start/solr${SOLR_VER}/config-set"
if terminus drush "$SITE_ENV" -- search-api-pantheon:postSchema "$SCHEMA_PATH"; then
  echo "::notice::Schema post completed"
else
  echo "::error::Schema post failed"
  FAILED=1
fi
echo "::endgroup::"

# Count pre-existing content (inherited from dev environment)
echo "::group::Generate test content"
BEFORE=$(tracked_items)
echo "Pre-existing tracked items: $BEFORE"

# Generate test content with core entity API (devel_generate is not Drupal 12 compatible)
echo "Generating five nodes..."
terminus drush "$SITE_ENV" -- ev "
  if (!\Drupal\node\Entity\NodeType::load('ci_test')) {
    \Drupal\node\Entity\NodeType::create(['type' => 'ci_test', 'name' => 'CI Test'])->save();
  }
  for (\$i = 1; \$i <= 5; \$i++) {
    \Drupal\node\Entity\Node::create(['type' => 'ci_test', 'title' => 'CI Generated Node ' . \$i, 'status' => 1])->save();
  }
"
terminus drush "$SITE_ENV" -- ev "echo 'Indexed items: ' . \Drupal\search_api\Entity\Index::load('primary')->indexItems() . PHP_EOL;"
EXPECTED=$((BEFORE + 5))
echo "::endgroup::"

# Verify Drupal's Search API tracked the generated content
echo "::group::Verify Search API index"
INDEXED=$(tracked_items)
if [ "$INDEXED" != "$EXPECTED" ]; then
  echo "::error::Search API reports $INDEXED indexed documents, expected $EXPECTED ($BEFORE pre-existing + 5 generated)"
  terminus drush "$SITE_ENV" -- sapd
  FAILED=1
else
  echo "::notice::Search API index count: $INDEXED (expected $EXPECTED)"
fi
echo "::endgroup::"

# Verify documents actually reached the Solr backend (not just tracked by Drupal)
echo "::group::Verify Solr document count"
FOUND=$(terminus drush "$SITE_ENV" -- search-api-pantheon:select '*' | grep -v notice | jq .response.numFound)
if [ "$FOUND" != "$EXPECTED" ]; then
  echo "::error::Solr reports $FOUND documents, expected $EXPECTED"
  terminus drush "$SITE_ENV" -- sapd
  FAILED=1
else
  echo "::notice::Solr document count: $FOUND (expected $EXPECTED)"
fi
echo "::endgroup::"

if [ "$FAILED" -ne 0 ]; then
  echo "::error::One or more tests failed"
  exit 1
fi

echo "All tests passed"
