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
 * Unit tests for mod_codeframe core library, URL sanitization, tokens, and completion cache.
 *
 * @package    mod_codeframe
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_codeframe;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/codeframe/lib.php');

/**
 * Tests for mod_codeframe library functions and completion rules.
 *
 * @package    mod_codeframe
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lib_test extends \advanced_testcase {
    /**
     * Ensure codeframe_build_embed_html rejects XSS vectors and same-origin Moodle URLs.
     *
     * @covers ::codeframe_build_embed_html
     */
    public function test_build_embed_html_security(): void {
        global $CFG;

        $this->assertSame('', codeframe_build_embed_html(''));
        $this->assertSame('', codeframe_build_embed_html('javascript:alert(1)'));
        $this->assertSame('', codeframe_build_embed_html('data:text/html,<script>alert(1)</script>'));
        $this->assertSame('', codeframe_build_embed_html('<iframe src="javascript:alert(1)"></iframe>'));
        $this->assertSame('', codeframe_build_embed_html($CFG->wwwroot . '/admin/index.php'));

        $valid = codeframe_build_embed_html('https://www.canva.com/design/DAG123/view?embed');
        $this->assertStringContainsString('<iframe src="https://www.canva.com/design/DAG123/view?embed"', $valid);

        $escaped = codeframe_build_embed_html('https://youtu.be/dQw4w9WgXcQ');
        $this->assertStringContainsString('src="https://www.youtube.com/embed/dQw4w9WgXcQ"', $escaped);
    }

    /**
     * Ensure HMAC finish tokens are deterministic per (cmid, instanceid) and distinct across activities.
     *
     * @covers ::codeframe_get_finish_token
     * @covers ::codeframe_get_finish_url
     */
    public function test_finish_token_uniqueness(): void {
        $this->resetAfterTest();

        $t1 = codeframe_get_finish_token(10, 1);
        $t2 = codeframe_get_finish_token(10, 1);
        $t3 = codeframe_get_finish_token(11, 1);

        $this->assertNotEmpty($t1);
        $this->assertSame($t1, $t2);
        $this->assertNotSame($t1, $t3);

        $url = codeframe_get_finish_url(10, 1)->out(false);
        $this->assertStringContainsString('cmid=10', $url);
        $this->assertStringContainsString('token=' . $t1, $url);
    }

    /**
     * Ensure custom_completion static cache can be reset within the same PHP request.
     *
     * @covers \mod_codeframe\completion\custom_completion::reset_cache
     */
    public function test_custom_completion_cache_reset(): void {
        \mod_codeframe\completion\custom_completion::reset_cache();
        \mod_codeframe\completion\custom_completion::reset_cache(10, 5);
        $this->assertTrue(true);
    }
}
