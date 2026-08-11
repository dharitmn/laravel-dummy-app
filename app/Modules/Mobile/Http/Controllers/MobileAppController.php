<?php

declare(strict_types=1);

namespace App\Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Mobile\Support\ApiClient;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every screen reads and writes through the central API, so the app
 * always shows exactly the same data as the web portal.
 */
class MobileAppController extends Controller
{
    public function dashboard(): View
    {
        $data = $this->getJson('dashboard');

        return view('mobile.dashboard', [
            'stats' => $data['stats'] ?? [],
            'deadlines' => $data['upcoming_deadlines'] ?? [],
        ]);
    }

    public function customers(Request $request): View
    {
        $response = ApiClient::authed()->get('customers', array_filter([
            'search' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'page' => $request->integer('page', 1),
            'per_page' => 20,
        ]));

        $this->failLoudly($response);

        return view('mobile.customers.index', [
            'customers' => $response->json('data') ?? [],
            'meta' => $response->json('meta') ?? [],
        ]);
    }

    public function createCustomer(): View
    {
        return view('mobile.customers.create');
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $response = ApiClient::authed()->post('customers', $request->only([
            'name', 'email', 'phone', 'company', 'status', 'notes',
        ]));

        if ($redirect = $this->redirectOnValidationError($response)) {
            return $redirect;
        }

        return redirect()
            ->route('mobile.customers.show', $response->json('data.uuid'))
            ->with('success', 'Customer created.');
    }

    public function customer(string $uuid): View
    {
        $customer = $this->getJson("customers/{$uuid}");
        $projects = $this->getJson('projects', ['customer' => $uuid, 'per_page' => 50]);

        return view('mobile.customers.show', [
            'customer' => $customer,
            'projects' => $projects,
        ]);
    }

    public function projects(Request $request): View
    {
        $response = ApiClient::authed()->get('projects', array_filter([
            'search' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'mine' => $request->boolean('mine') ? 1 : null,
            'page' => $request->integer('page', 1),
            'per_page' => 20,
        ]));

        $this->failLoudly($response);

        return view('mobile.projects.index', [
            'projects' => $response->json('data') ?? [],
            'meta' => $response->json('meta') ?? [],
        ]);
    }

    public function createProject(): View
    {
        // Customer picker options; users listing needs users.view, so degrade quietly.
        $customers = $this->getJson('customers', ['per_page' => 100]);
        $assignees = rescue(
            fn () => ApiClient::authed()->get('users', ['per_page' => 100])->json('data') ?? [],
            [],
            false,
        );

        return view('mobile.projects.create', [
            'customers' => $customers,
            'assignees' => $assignees,
        ]);
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $response = ApiClient::authed()->post('projects', array_filter($request->only([
            'name', 'customer', 'status', 'priority', 'start_date',
            'due_date', 'assignee', 'budget', 'description',
        ])));

        if ($redirect = $this->redirectOnValidationError($response)) {
            return $redirect;
        }

        return redirect()
            ->route('mobile.projects.show', $response->json('data.uuid'))
            ->with('success', 'Project created.');
    }

    public function project(string $uuid): View
    {
        return view('mobile.projects.show', [
            'project' => $this->getJson("projects/{$uuid}"),
        ]);
    }

    public function notifications(): View
    {
        $response = ApiClient::authed()->get('notifications', ['per_page' => 30]);

        $this->failLoudly($response);

        return view('mobile.notifications', [
            'notifications' => $response->json('data') ?? [],
        ]);
    }

    public function markNotificationRead(string $id): RedirectResponse
    {
        rescue(fn () => ApiClient::authed()->patch("notifications/{$id}/read"), report: false);

        return back();
    }

    /**
     * GET an endpoint and return the `data` payload, aborting on hard errors.
     */
    protected function getJson(string $path, array $query = []): array
    {
        $response = ApiClient::authed()->get($path, $query);

        $this->failLoudly($response);

        return $response->json('data') ?? [];
    }

    protected function failLoudly(Response $response): void
    {
        if ($response->status() === 401) {
            session()->forget(['mobile.token', 'mobile.user']);

            throw new HttpResponseException(redirect()->route('mobile.login'));
        }

        if ($response->failed()) {
            abort(502, 'The server returned an error ('.$response->status().').');
        }
    }

    protected function redirectOnValidationError(Response $response): ?RedirectResponse
    {
        if ($response->status() === 422) {
            $errors = collect($response->json('errors') ?? [])
                ->map(fn ($messages) => (array) $messages)
                ->all();

            return back()->withInput()->withErrors($errors ?: ['name' => $response->json('message') ?? 'Validation failed.']);
        }

        $this->failLoudly($response);

        return null;
    }
}
