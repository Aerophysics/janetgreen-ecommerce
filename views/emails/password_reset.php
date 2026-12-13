<?php
/*
 * AI Declaration (Customer views)
 * Your contribution: 70%
 *     I handled the page list and flow, what each page shows, the pickup-only and no-returns wording,
 *     contact details and policies, the reference designs I chose, every layout fix I asked for, and
 *     testing each page on phone and desktop.
 *     Why I did this myself: the look, wording and flow of the shop must match the owner's business
 *     and what customers in Accra expect.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the HTML/PHP page templates and form markup, from my page designs from my
 *     instructions.
 *     Why AI: to turn my page designs into consistent markup quickly.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/** Password reset e-mail. Expects $name, $link, $minutes. Rendered with render_to_string(). */ ?>
<div style="font-family:Georgia,'Times New Roman',serif;max-width:560px;margin:auto;color:#141a16">
    <h2 style="color:#0f2a1b;font-weight:500">Reset your password</h2>
    <p>Hi <?= e($name) ?>,</p>
    <p>We received a request to reset the password for your Janet Green Plastic Ventures account. Click the button below to choose a new password:</p>
    <p style="margin:28px 0">
        <a href="<?= e($link) ?>" style="background:#141a16;color:#ffffff;padding:12px 26px;border-radius:999px;text-decoration:none">Choose a new password</a>
    </p>
    <p style="font-size:14px;color:#555">This link works once and expires in <?= (int) $minutes ?> minutes. If the button doesn't work, copy this address into your browser:<br>
        <a href="<?= e($link) ?>"><?= e($link) ?></a></p>
    <p style="font-size:14px;color:#555">If you didn't ask for this, you can ignore this e-mail — your password will not change.</p>
    <p>— Janet Green Plastic Ventures</p>
</div>
