<?php

use Laravel\Dusk\Browser;

test('public catalog and account forms work at desktop and phone widths', function () {
    $this->browse(function (Browser $browser) {
        foreach ([[1440, 900], [390, 844]] as [$width, $height]) {
            $browser->resize($width, $height)
                ->visit('/')
                ->assertSee('Browse products')
                ->click('main a')
                ->assertPathIs('/products')
                ->type('search', 'qa-missing-item-832')
                ->press('Search')
                ->assertPathIs('/products/search')
                ->assertSee('No products found.')
                ->visit('/user/cart')
                ->assertPathIs('/login')
                ->waitFor('input[name=email]')
                ->visit('/register')
                ->waitFor('input[name=name]')
                ->assertMissing('input[name=role]');
        }
    });
});
