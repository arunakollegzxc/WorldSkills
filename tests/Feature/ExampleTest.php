<?php

it('redirects the entry point to the organizer area', function () {
    $this->get('/')->assertRedirect('/events');
});
