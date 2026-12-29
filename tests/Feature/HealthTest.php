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

it('limits database probes without limiting the basic uptime check', function () {
    foreach (range(1, 6) as $attempt) {
        $this->getJson('/api/v1/health?deep=1')->assertOk();
    }

    $this->getJson('/api/v1/health?deep=1')->assertTooManyRequests();
    $this->getJson('/api/v1/health')->assertOk();
});
