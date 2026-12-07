<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    const READ_PERMISSION = "admin.webhooks.read";
    const WRITE_PERMISSION = "admin.webhooks.write";

    public function index()
    {
        $this->checkAnyPermission([self::READ_PERMISSION, self::WRITE_PERMISSION]);

        return view('admin.webhooks.index', [
            'webhooks' => Webhook::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        return view('admin.webhooks.create');
    }

    public function store(Request $request)
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        $request->validate([
            'name' => 'required|string|max:191',
            'url' => [
                'required',
                'url',
                'string',
                'max:2048',
                'regex:/^https:\/\/(discord\.com|discordapp\.com|canary\.discord\.com|ptb\.discord\.com)\/api\/webhooks\/\d+\/[\w-]+$/',
            ],
            'enabled' => 'nullable|boolean',
        ], [
            'url.regex' => __('The URL must be a Discord webhook URL.'),
        ]);

        Webhook::create([
            'name' => $request->name,
            'url' => $request->url,
            'enabled' => $request->boolean('enabled'),
        ]);

        return redirect()->route('admin.webhooks.index')
            ->with('success', __('Discord webhook has been created!'));
    }

    public function destroy(Webhook $webhook)
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        $webhook->delete();

        return redirect()->back()
            ->with('success', __('Discord webhook has been removed!'));
    }
}
