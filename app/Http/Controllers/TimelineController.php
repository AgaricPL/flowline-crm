<?php

namespace App\Http\Controllers;

use App\Flow\CustomerTimeline;
use App\Models\Customer;
use Illuminate\Contracts\View\View;

class TimelineController extends Controller
{
    public function show(Customer $customer): View
    {
        return view('timeline.show', [
            'customer' => $customer,
            'graph' => json_encode(CustomerTimeline::graph($customer), JSON_THROW_ON_ERROR),
        ]);
    }
}
