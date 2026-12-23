<?php

use App\Ai\Agents\AdminAssistant;
use Laravel\Converse\Facades\Converse;

Converse::agent('assistant', AdminAssistant::class)->connection('web');
