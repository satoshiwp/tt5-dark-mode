<?php
/**
 * View script dependencies for the Toggle block.
 *
 * tt5dm-core is the sole dependency: provides the window.__tt5dm state API.
 * WordPress automatically pulls core.js via the dependency chain when
 * a page contains this block.
 *
 * @package TT5_Dark_Mode
 * @since   2.0.0
 */
return array(
	'dependencies' => array( 'tt5dm-core' ),
	'version'      => '1.0.0',
);
