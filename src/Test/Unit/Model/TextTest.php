<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model;

use Infrangible\CatalogSeo\Model\Text;
use PHPUnit\Framework\TestCase;

/**
 * Tests the plain texts and their shortening.
 */
class TextTest extends TestCase
{
    /**
     * HTML becomes plain text with single spaces.
     */
    public function testCleansHtml(): void
    {
        $text = new Text();

        $this->assertSame(
            'Soft & warm. Made in "Italy".',
            $text->clean("<p>Soft &amp; warm.</p><p>Made in &quot;Italy&quot;.</p>\n ")
        );
        $this->assertSame('42', $text->clean(42));
        $this->assertSame('', $text->clean(null));
        $this->assertSame('', $text->clean(['a']));
        $this->assertSame('', $text->clean(true));
    }

    /**
     * Long texts are shortened at the end of a word, short texts and texts without limit stay as they are.
     */
    public function testTruncatesAtTheEndOfAWord(): void
    {
        $text = new Text();

        $this->assertSame('Joust Duffle Bag', $text->truncate(' Joust Duffle Bag ', 0));
        $this->assertSame('Joust Duffle Bag', $text->truncate('Joust Duffle Bag', 16));
        $this->assertSame('Joust Duffle', $text->truncate('Joust Duffle Bag', 15));
        $this->assertSame('Joust Duffle', $text->truncate('Joust Duffle Bag', 12));
        $this->assertSame('Joust', $text->truncate('Joust - Duffle Bag', 7));
        // a word longer than half of the limit is cut
        $this->assertSame('Butter', $text->truncate('Butterflies', 6));
        // characters, not bytes
        $this->assertSame('Café', $text->truncate('Cafés', 4));
    }
}
