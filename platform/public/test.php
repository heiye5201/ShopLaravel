<?php

use Illuminate\Container\Container;

class Teacher
{
    public function __construct(Peoper $peoper) {}

    public function teaching(Peoper $peoper)
    {
        return 'teaching lession';
    }
}

class Peoper
{
    public function __construct(Teacher $teacher) {}

    public function eat()
    {
        return "eat foot";
    }
}

$container = new Container();

$container->get(Teacher::class);

