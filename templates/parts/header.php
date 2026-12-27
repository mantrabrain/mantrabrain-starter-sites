<?php
/**
 * Stands in for the header of the theme when a template of a plugin asks for it.
 *
 * @package Mantrio
 */

defined( 'ABSPATH' ) || exit;

Mantrio\Builder\Frame::swap_back();
Mantrio\Builder\Frame::open();
echo '<div class="mantrio-wrap">';
