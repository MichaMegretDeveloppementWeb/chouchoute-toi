<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Falcon\Analytics\Enums\MeasureState;
use Falcon\Analytics\Facades\Analytics;
use Illuminate\View\View;

class LegalController extends Controller
{
    /** The legal notice · its cookie section offers to refuse the audience measure, or to resume it. */
    public function __invoke(): View
    {
        return view('web.legal.index', [
            'measureRefused' => Analytics::state() === MeasureState::Refused,
        ]);
    }
}
