<?php

namespace Tests\App;

use Tests\TestCase;
use App\Helpers\I18n;

class I18nTest extends TestCase
{
    public function testSetAndGetLang()
    {
        I18n::setLang('en');
        $this->assertEquals('en', I18n::getLang());

        I18n::setLang('pl');
        $this->assertEquals('pl', I18n::getLang());
    }

    public function testInvalidLangIsIgnored()
    {
        I18n::setLang('pl'); // Ustaw bazowy
        I18n::setLang('fr'); // Spróbuj ustawić nieobsługiwany
        
        $this->assertEquals('pl', I18n::getLang(), 'Nieobsługiwany język powinien zostać zignorowany.');
    }

    public function testPlaceholderReplacement()
    {
        // Testowanie podmieniania zmiennych
        // Symulujemy pustą tablicę tłumaczeń by get() zachował się fallback-owo na klucz
        
        $translated = I18n::get('Hello :name, your score is :score!', [
            'name' => 'Alice',
            'score' => 100
        ]);
        
        $this->assertEquals('Hello Alice, your score is 100!', $translated);
    }
}
