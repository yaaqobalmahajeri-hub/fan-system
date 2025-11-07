<?php
class AdminController
{
    public function index()
    {
        echo json_encode(['admin' => 'ok']);
    }
}
