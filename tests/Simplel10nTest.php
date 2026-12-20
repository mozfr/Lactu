<?php

use PHPUnit\Framework\TestCase;

class Simplel10nTest extends TestCase
{
    protected function tearDown(): void
    {
        Simplel10n::reset();
    }

    public function test_untranslated_strings_are_returned_as_is(): void
    {
        new Simplel10n('en');

        $this->assertSame('Not a known string', Simplel10n::getString('Not a known string'));
        $this->assertSame('Not a known string', _g('Not a known string', 'a comment'));
    }

    public function test_strings_are_translated_in_the_selected_locale(): void
    {
        new Simplel10n('fr');

        $this->assertSame('Mot de passe&nbsp;:', Simplel10n::getString('Password:'));
    }

    public function test_the_ok_marker_is_only_kept_for_the_extraction_script(): void
    {
        new Simplel10n('fr');

        // ";Administration" is translated "Administration {ok}" in fr.lang
        $this->assertSame('Administration', Simplel10n::getString('Administration'));
        $this->assertSame('Administration {ok}', Simplel10n::extractString('Administration'));
    }

    public function test_changing_locale_forgets_the_previous_one(): void
    {
        new Simplel10n('fr');
        new Simplel10n('en');

        $this->assertSame('Password:', Simplel10n::getString('Password:'));
    }

    public function test_unknown_locale_falls_back_to_the_original_strings(): void
    {
        $l10n = new Simplel10n('xx');

        $this->assertSame('xx', $l10n->locale);
        $this->assertSame('Password:', Simplel10n::getString('Password:'));
    }

    public function test_reset_forgets_the_translations(): void
    {
        new Simplel10n('fr');
        Simplel10n::reset();

        $this->assertSame('Password:', Simplel10n::getString('Password:'));
    }
}
