<?php

namespace App\Tests\Service;

use App\Service\ContentCleaner;
use PHPUnit\Framework\TestCase;

class ContentCleanerTest extends TestCase
{
    private const BREAK = '<p class="awal-break" aria-hidden="true"></p>';

    public function testRemovesLeadingAndTrailingEmptyParagraphs(): void
    {
        $html = '<p>&nbsp;</p><p> </p><p><br></p><p>نص</p><p>&nbsp;</p><p></p>';

        self::assertSame('<p>نص</p>', ContentCleaner::clean($html));
    }

    public function testCollapsesRunsOfEmptyParagraphs(): void
    {
        $html = '<p>بيت أول</p><p>&nbsp;</p><p><span>&nbsp;</span></p><p><br/></p><p>بيت ثانٍ</p>';

        self::assertSame('<p>بيت أول</p>'.self::BREAK.'<p>بيت ثانٍ</p>', ContentCleaner::clean($html));
    }

    public function testStripsWordLeftovers(): void
    {
        $html = '<p><!--[if gte mso 9]><xml><w:WordDocument><w:View>Normal</w:View></w:WordDocument></xml><![endif]--></p>'
            .'<style>table.MsoNormalTable{mso-style-name:"Tableau Normal";}</style>'
            .'<p class="MsoNormal" style="font-family: Liberation Serif; text-align: center; mso-bidi-language: HI">Bonjour<o:p></o:p></p>';

        self::assertSame('<p style="text-align: center">Bonjour</p>', ContentCleaner::clean($html));
    }

    public function testRemovesSpacesAtLineStart(): void
    {
        $html = '<p>&nbsp;&nbsp; Were I ever<br>&nbsp; to write</p><p><span>&nbsp;  a letter</span></p>';

        self::assertSame('<p>Were I ever<br>to write</p><p><span>a letter</span></p>', ContentCleaner::clean($html));
    }

    public function testRemovesTitleRepeatedAtTop(): void
    {
        self::assertSame('<p>نص</p>', ContentCleaner::clean('<p><strong>حيوات سيلفيا بلاث</strong></p><p>نص</p>', 'حيوات سيلفيا بلاث'));
        self::assertSame('<p>نص</p>', ContentCleaner::clean('<h2>Poems</h2><p>&nbsp;</p><p>نص</p>', 'Poems'));
        // titre suivi d'une autre ligne dans le même paragraphe
        self::assertSame('<p>(1932 – 1963)</p>', ContentCleaner::clean('<p>حيوات سيلفيا بلاث<br>(1932 – 1963)</p>', 'حيوات سيلفيا بلاث'));
        // titre différent : rien n'est retiré
        self::assertSame('<p>IRIS MIRANDA</p>', ContentCleaner::clean('<p>IRIS MIRANDA</p>', 'LOCUS (1-IV)'));
    }

    public function testLanguage(): void
    {
        self::assertSame('ar', ContentCleaner::language('<p>أَمْضِي فِي الْحُبِّ كَمَنْ يَمْضِي إِلَى حَتْفِهِ</p>'));
        self::assertSame('en', ContentCleaner::language('<p>Were I ever to write a letter, that is, if there were someone whom I would like to get a letter from me</p>'));
        self::assertSame('fr', ContentCleaner::language('<p>J’ai bien pris soin de laisser le temps couler, glisser sur les évènements et réduire le silence</p>'));
        self::assertSame('es', ContentCleaner::language('<p>Locus amoenus: el jardín de los recuerdos y la casa en que vivía con mi madre</p>'));
        self::assertSame('ar', ContentCleaner::language(''));
    }

    public function testEmptyContent(): void
    {
        self::assertSame('', ContentCleaner::clean(null));
        self::assertSame('', ContentCleaner::clean('<p>&nbsp;</p>'));
    }
}
