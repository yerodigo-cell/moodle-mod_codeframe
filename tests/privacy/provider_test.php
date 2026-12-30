<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Privacy provider unit tests for mod_codeframe.
 *
 * @package    mod_codeframe
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_codeframe\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the mod_codeframe GDPR privacy provider.
 *
 * @package    mod_codeframe
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \mod_codeframe\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Ensure metadata declares both codeframe_completion and codeframe_time tables.
     *
     * @covers ::get_metadata
     */
    public function test_get_metadata(): void {
        $collection = new collection('mod_codeframe');
        $newcollection = provider::get_metadata($collection);
        $items = $newcollection->get_collection();

        $this->assertCount(2, $items);
    }
}
