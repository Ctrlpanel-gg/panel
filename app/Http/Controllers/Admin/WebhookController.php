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
            'type' => 'required|string|in:generic,discord',
            'url' => 'required|url|string|max:2048',
            'enabled' => 'nullable|boolean',
        ]);

        if ($request->type === 'discord'
            && !preg_match('#^https://(discord\.com|discordapp\.com|canary\.discord\.com|ptb\.discord\.com)/api/webhooks/\d+/[\w-]+$#', $request->url)) {
            return redirect()->back()->withInput()
                ->withErrors(['url' => __('The URL must be a Discord webhook URL.')]);
        }

        Webhook::create([
            'name' => $request->name,
            'url' => $request->url,
            'type' => $request->type,
            'enabled' => $request->boolean('enabled'),
        ]);

        return redirect()->route('admin.webhooks.index')
            ->with('success', __('Webhook has been created!'));
    }

    public function destroy(Webhook $webhook)
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        $webhook->delete();

        return redirect()->back()
            ->with('success', __('Webhook has been removed!'));
    }
}
