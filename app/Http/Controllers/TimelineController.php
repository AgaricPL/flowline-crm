<?php

namespace App\Http\Controllers;

use App\Flow\CustomerTimeline;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TimelineController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $query = $this->searchQuery($request);

        if ($request->filled('customer')) {
            $customer = Customer::query()->find($request->integer('customer'));

            if ($customer instanceof Customer) {
                return redirect()->route('timeline.show', array_filter([
                    'customer' => $customer,
                    'q' => $query !== '' ? $query : null,
                ]));
            }
        }

        return view('timeline.show', [
            'customer' => null,
            'graph' => null,
            'query' => $query,
            'customers' => $this->customerChoices($query),
        ]);
    }

    public function show(Request $request, Customer $customer): View
    {
        $query = $this->searchQuery($request);

        return view('timeline.show', [
            'customer' => $customer,
            'graph' => json_encode(CustomerTimeline::graph($customer), JSON_THROW_ON_ERROR),
            'query' => $query,
            'customers' => $this->customerChoices($query, $customer),
        ]);
    }

    private function searchQuery(Request $request): string
    {
        return trim($request->string('q')->toString());
    }

    /**
     * @return Collection<int, Customer>
     */
    private function customerChoices(string $query, ?Customer $selected = null): Collection
    {
        $customers = Customer::query()
            ->when($query !== '', function (Builder $builder) use ($query): void {
                $like = '%'.addcslashes($query, '%_\\').'%';

                $builder->where(function (Builder $builder) use ($like): void {
                    $builder->where('name', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like);
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->limit(50)
            ->get();

        if ($selected instanceof Customer && ! $customers->contains(fn (Customer $customer): bool => $customer->is($selected))) {
            $customers->prepend($selected);
        }

        return $customers;
    }
}
