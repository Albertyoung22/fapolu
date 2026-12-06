月金弓
}

// Skip processing if message is from admin itself to avoid loop
if (in_array($user_id, $admin_ids) && (strpos($user_text, '⚡') === 0 || strpos($user_text, '🌸') === 0 ||
strpos($user_text, '🚨') === 0)) {
continue;
}

$response_msg = process_customer_text($user_text, $profile);
reply_messages($reply_token, array($response_msg));
continue;
}
}
}

echo json_encode(array('status' => 'success'));