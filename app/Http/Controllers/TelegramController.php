<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Telegram\Bot\Laravel\Facades\Telegram;

class TelegramController extends Controller
{
    //
    public function start(){
        $response = Telegram::bot('mybot')->getMe();
        dd($response);

    }

    
}
