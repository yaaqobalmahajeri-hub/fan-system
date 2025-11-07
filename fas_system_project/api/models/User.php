<?php
class User
{
    public $id;
    public $username;
    public $password;

    public static function findByUsername($username)
    {
        // stub: real implementation should query the database
        return null;
    }
}
