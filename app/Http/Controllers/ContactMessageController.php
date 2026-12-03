<?php

namespace App\Http\Controllers;

use App\Models\Contact_message;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
  public function index()
  {
      $messages = Contact_message::all();
      return response()->json($messages);
  }

  public function store(Request $request) {
      $request->validate([
          'name' => 'required|string|max:255',
          'email' => 'required|email|max:255',
          'message' => 'required|string|max:1000',
      ]);

      $message = Contact_message::create($request->all());
      return response()->json($message, 201);
  }

    public function show($id) {
        $message = Contact_message::find($id);
        if ($message) {
            return response()->json($message);
        } else {
            return response()->json(['message' => 'Message not found'], 404);
        }
    }

    public function destroy($id) {
        $message = Contact_message::find($id);
        if ($message) {
            $message->delete();
            return response()->json(['message' => 'Message deleted successfully']);
        } else {
            return response()->json(['message' => 'Message not found'], 404);
        }
    }

}