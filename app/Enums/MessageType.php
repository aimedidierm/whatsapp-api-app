<?php

namespace App\Enums;

enum MessageType: string
{
    case Text = 'text';
    case Template = 'template';
    case Image = 'image';
    case Audio = 'audio';
    case Video = 'video';
    case Document = 'document';
    case Sticker = 'sticker';
    case Location = 'location';
    case Contacts = 'contacts';
    case Interactive = 'interactive';
    case Button = 'button';
    case Reaction = 'reaction';
    case Unsupported = 'unsupported';

    /**
     * Get the types that can be sent through the API.
     *
     * @return list<self>
     */
    public static function sendable(): array
    {
        return [self::Text, self::Template];
    }
}
