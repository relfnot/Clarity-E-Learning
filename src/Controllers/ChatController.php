<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\ChatService;

final class ChatController
{
    public function courseMessages(Request $request): never
    {
        $courseId = $request->intParam('id');
        $afterId = $request->query('after_id') !== null ? (int) $request->query('after_id') : null;
        $beforeId = $request->query('before_id') !== null ? (int) $request->query('before_id') : null;
        $limit = (int) $request->query('limit', 50);

        $messages = (new ChatService())->listCourseMessages($courseId, $request->user() ?? [], $afterId, $beforeId, $limit);
        Response::json($messages, 200);
    }

    public function sendCourseMessage(Request $request): never
    {
        $courseId = $request->intParam('id');
        $body = (string) ($request->body()['body'] ?? '');
        $msg = (new ChatService())->sendCourseMessage($courseId, $request->user() ?? [], $body);
        Response::json($msg, 201);
    }

    public function contacts(Request $request): never
    {
        $search = $request->query('search');
        $contacts = (new ChatService())->listContacts($request->user() ?? [], is_string($search) ? $search : null);
        Response::json($contacts, 200);
    }

    public function directMessages(Request $request): never
    {
        $otherUserId = $request->intParam('user_id');
        $afterId = $request->query('after_id') !== null ? (int) $request->query('after_id') : null;
        $beforeId = $request->query('before_id') !== null ? (int) $request->query('before_id') : null;
        $limit = (int) $request->query('limit', 50);

        $messages = (new ChatService())->listDirectMessages($otherUserId, $request->user() ?? [], $afterId, $beforeId, $limit);
        Response::json($messages, 200);
    }

    public function sendDirectMessage(Request $request): never
    {
        $otherUserId = $request->intParam('user_id');
        $body = (string) ($request->body()['body'] ?? '');
        $msg = (new ChatService())->sendDirectMessage($otherUserId, $request->user() ?? [], $body);
        Response::json($msg, 201);
    }
}
