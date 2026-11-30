<?php

namespace App\Http\Controllers;

use App\Jobs\SendMessageJob;
use App\Models\DeliveryLog;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunicationController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    /** Communication centre: message list + history. */
    public function index(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $messages = Message::where('school_id', $school->id)
            ->when($request->input('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->with(['sender', 'template'])->latest()->paginate(20)->withQueryString();

        return view('communication.index', ['messages' => $messages, 'school' => $school]);
    }

    public function create(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);

        return view('communication.form', [
            'school' => $school,
            'templates' => MessageTemplate::where('school_id', $school->id)->where('is_active', true)->orderBy('name')->get(),
            'classes' => SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get(),
            'sections' => Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->with('schoolClass')->get(),
            'users' => User::where('school_id', $school->id)->where('status', 'active')->orderBy('name')->limit(200)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate([
            'type' => ['required', Rule::in(Message::TYPES)],
            'audience_type' => ['required', Rule::in(Message::AUDIENCES)],
            'class_id' => ['nullable', 'uuid', 'exists:classes,id'],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'],
            'recipient_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'message_template_id' => ['nullable', 'uuid', 'exists:message_templates,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => [Rule::in(Message::CHANNELS)],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        if ($v['audience_type'] === 'user' && empty($v['recipient_user_id'])) {
            return back()->withErrors(['recipient_user_id' => 'Choose the individual recipient.'])->withInput();
        }
        if (in_array($v['audience_type'], ['class', 'parents_of_class'], true) && empty($v['class_id'])) {
            return back()->withErrors(['class_id' => 'Choose the class.'])->withInput();
        }
        if ($v['audience_type'] === 'section' && empty($v['section_id'])) {
            return back()->withErrors(['section_id' => 'Choose the section.'])->withInput();
        }

        // A template fills subject/body when the sender leaves them blank.
        if (! empty($v['message_template_id'])) {
            $template = MessageTemplate::where('school_id', $school->id)->findOrFail($v['message_template_id']);
            $v['subject'] = ($v['subject'] ?? null) ?: $template->subject;
            $v['body'] = ($v['body'] ?? null) ?: $template->body;
            $v['type'] = $v['type'] ?: $template->category;
        }
        if (empty($v['subject'] ?? null) || empty($v['body'] ?? null)) {
            return back()->withErrors(['body' => 'Subject and message body are required (pick a template or type them).'])->withInput();
        }

        $scheduled = ! empty($v['scheduled_at']) && now()->lt($v['scheduled_at']);
        $message = Message::create([
            'school_id' => $school->id, 'sender_user_id' => $request->user()->id,
            'message_template_id' => $v['message_template_id'] ?? null,
            'type' => $v['type'], 'audience_type' => $v['audience_type'],
            'class_id' => $v['class_id'] ?? null, 'section_id' => $v['section_id'] ?? null,
            'recipient_user_id' => $v['recipient_user_id'] ?? null,
            'subject' => $v['subject'], 'body' => $v['body'], 'channels' => $v['channels'],
            'status' => $scheduled ? 'scheduled' : 'queued',
            'scheduled_at' => $v['scheduled_at'] ?? null,
        ]);

        if (! $scheduled) {
            SendMessageJob::dispatch($message);
        }

        return redirect()->route('communication.show', $message)->with('success',
            $scheduled ? 'Message scheduled.' : 'Message queued for delivery.');
    }

    public function show(Request $request, Message $message)
    {
        $this->ensureSchoolScope($message);
        $message->load(['sender', 'template']);
        $recipients = $message->recipients()->with('user')->paginate(25)->withQueryString();
        $logs = DeliveryLog::where('message_id', $message->id)->latest()->limit(20)->get();

        return view('communication.show', ['message' => $message, 'recipients' => $recipients, 'logs' => $logs]);
    }

    public function sendNow(Request $request, Message $message)
    {
        $this->ensureSchoolScope($message);
        if (! in_array($message->status, ['draft', 'scheduled', 'failed'], true)) {
            return back()->withErrors(['status' => 'Only a draft, scheduled or failed message can be sent now.']);
        }
        $message->update(['status' => 'queued', 'scheduled_at' => null]);
        SendMessageJob::dispatch($message);

        return back()->with('success', 'Message queued for delivery.');
    }

    // ---- Templates ----

    public function templates(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $templates = MessageTemplate::where('school_id', $school->id)
            ->when($request->input('category'), fn ($q, $v) => $q->where('category', $v))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('communication.templates', ['templates' => $templates]);
    }

    public function templateCreate()
    {
        return view('communication.template-form', ['template' => new MessageTemplate()]);
    }

    public function templateStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(MessageTemplate::CATEGORIES)],
            'channel' => ['required', Rule::in(MessageTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $v['school_id'] = $school->id;
        $v['is_active'] = (bool) ($v['is_active'] ?? true);
        MessageTemplate::create($v);

        return redirect()->route('communication.templates')->with('success', 'Template saved.');
    }

    public function templateEdit(MessageTemplate $template)
    {
        $this->ensureSchoolScope($template);

        return view('communication.template-form', ['template' => $template]);
    }

    public function templateUpdate(Request $request, MessageTemplate $template)
    {
        $this->ensureSchoolScope($template);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(MessageTemplate::CATEGORIES)],
            'channel' => ['required', Rule::in(MessageTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $v['is_active'] = (bool) ($v['is_active'] ?? false);
        $template->update($v);

        return redirect()->route('communication.templates')->with('success', 'Template updated.');
    }

    public function templateDestroy(MessageTemplate $template)
    {
        $this->ensureSchoolScope($template);
        $template->delete();

        return redirect()->route('communication.templates')->with('success', 'Template deleted.');
    }

    // ---- Provider / channel settings ----

    public function providers(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $settings = SettingsService::all($school->id);
        $channels = [];
        foreach (['email', 'sms', 'whatsapp', 'push'] as $channel) {
            $channels[$channel] = [
                'provider' => $settings["comm.{$channel}.provider"] ?? ($channel === 'email' ? config('mail.default') : null),
                'sender' => $settings["comm.{$channel}.sender"] ?? null,
                'configured' => $channel === 'email'
                    ? true // log mailer locally; real SMTP when MAIL_* is set
                    : (bool) ($settings["comm.{$channel}.configured"] ?? false),
                'errors' => DeliveryLog::where('school_id', $school->id)->where('channel', $channel)
                    ->where('status', 'failed')->latest()->limit(5)->get(),
            ];
        }

        return view('communication.providers', ['channels' => $channels, 'school' => $school]);
    }

    public function providersUpdate(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate([
            'sms_provider' => ['nullable', 'string', 'max:100'],
            'sms_sender' => ['nullable', 'string', 'max:100'],
            'sms_api_key' => ['nullable', 'string', 'max:500'],
            'whatsapp_provider' => ['nullable', 'string', 'max:100'],
            'whatsapp_sender' => ['nullable', 'string', 'max:100'],
            'whatsapp_api_key' => ['nullable', 'string', 'max:500'],
            'push_provider' => ['nullable', 'string', 'max:100'],
            'push_api_key' => ['nullable', 'string', 'max:500'],
        ]);

        // API keys are NEVER stored: a pasted key only flips the "configured"
        // flag, and the key itself must live in the server environment.
        foreach (['sms', 'whatsapp', 'push'] as $channel) {
            SettingsService::put($school->id, "comm.{$channel}.provider", $v["{$channel}_provider"] ?? '', 'communication');
            if ($channel !== 'push') {
                SettingsService::put($school->id, "comm.{$channel}.sender", $v["{$channel}_sender"] ?? '', 'communication');
            }
            SettingsService::put($school->id, "comm.{$channel}.configured", ! empty($v["{$channel}_api_key"]), 'communication');
        }

        return redirect()->route('communication.providers')->with('success',
            'Provider settings saved. API keys are not stored here — set them in the server environment.');
    }
}
