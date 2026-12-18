<?php

it('reports the api as healthy', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('answers the bare server address, so an uptime monitor on it sees the api up', function () {
    $this->get('/')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});
