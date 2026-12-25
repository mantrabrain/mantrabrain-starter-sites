<?php
/**
 * Stands in for the header of the theme when a template of a plugin asks for it.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

Blocklify\Builder\Frame::swap_back();
Blocklify\Builder\Frame::open();
echo '<div class="bk-wrap">';
