<?php

namespace hypeJunction\Folders\Upgrades;

use Elgg\Upgrade\AsynchronousUpgrade;
use Elgg\Upgrade\Result;

/**
 * Migrates plugin settings from the Elgg 3.x plugin entity (title='hypeFolders')
 * to the Elgg 4.x entity (title='hypefolders').
 *
 * In Elgg 3.x the manifest <id> was 'hypeFolders' (camelCase). Elgg 4.x derives
 * the plugin ID from the directory name ('hypefolders', lowercase). Because Elgg
 * matches plugin entities by title, the 3.x entity is orphaned on upgrade and
 * admin-configured settings (group_folders, user_folders,
 * user_folders_restrict_by_owner) become inaccessible.
 */
class MigratePluginId extends AsynchronousUpgrade {

	const OLD_ID = 'hypeFolders';
	const NEW_ID = 'hypefolders';

	/**
     * @return int
     */
    public function getVersion(): int {
		return 2026041702;
	}

	/**
     * @return bool
     */
    public function shouldBeSkipped(): bool {
		return !$this->getOldPluginEntity() instanceof \ElggPlugin;
	}

	/**
     * @return bool
     */
    public function needsIncrementOffset(): bool {
		return false;
	}

	/**
     * @return int
     */
    public function countItems(): int {
		return self::UNKNOWN_COUNT;
	}

	/**
     * @param Result $result
     * @param mixed $offset
     * @return Result
     */
    public function run(Result $result, $offset): Result {
		$old = $this->getOldPluginEntity();
		if (!$old instanceof \ElggPlugin) {
			$result->markComplete();
			return $result;
		}

		$new = \elgg_get_plugin_from_id(self::NEW_ID);
		if (!$new instanceof \ElggPlugin) {
			$result->addError(self::NEW_ID . ' plugin entity not found; cannot migrate settings');
			$result->markComplete();
			return $result;
		}

		$settings = $old->getAllSettings();
		foreach ($settings as $name => $value) {
			if ($name === \ElggPlugin::PRIORITY_SETTING_NAME) {
				continue;
			}

			if ($new->getSetting($name) === null) {
				if ($new->setSetting($name, $value)) {
					$result->addSuccesses();
				} else {
					$result->addError("hypefolders: failed to migrate setting '{$name}'");
					$result->addFailures();
				}
			} else {
				$result->addSuccesses();
			}
		}

		$result->markComplete();
		return $result;
	}

	/**
     * @return ?ElggPlugin
     */
    private function getOldPluginEntity(): ?\ElggPlugin {
$entities = \elgg_get_entities([
			'type' => 'object',
			'subtype' => 'plugin',
			'metadata_name_value_pairs' => [
				['name' => 'title', 'value' => self::OLD_ID],
			],
			'limit' => 1,
			'ignore_access' => true,
		]);

		return $entities[0] instanceof \ElggPlugin ? $entities[0] : null;
	}
}
