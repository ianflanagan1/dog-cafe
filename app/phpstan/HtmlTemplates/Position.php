<?php

declare(strict_types=1);

namespace PhpStanRules\HtmlTemplates;

/**
 * Where in a template's HTML a placeholder sits, which decides what a value there can do.
 */
enum Position
{
    case Text;
    case QuotedAttribute;
    // The start of an address in a quoted attribute, where a value can choose the scheme or the site
    case AddressStart;
    // A quoted attribute that holds code or a document: an event handler, `style` or `srcdoc`
    case CodeAttribute;
    case UnquotedAttribute;
    // Inside a tag, but not in an attribute's value
    case Tag;
    case ScriptOrStyle;
}
