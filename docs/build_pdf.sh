#!/bin/bash
# AI Declaration (Deployment)
# Your contribution: 34%
#     I handled buying the domain, the Cloudflare account, the server, and deciding to put the shop
#     behind Cloudflare.
#     Why I did this myself: the accounts, hosting and go-live decisions are mine to make.
# AI contribution: 66% (Claude by Anthropic, through Claude Code)
#     AI drafted the Cloudflare Worker code, server rules and deploy scripts from my instructions.
#     Why AI: Cloudflare Worker and server configuration needed specialist knowledge.
#     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
#     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
#     the live site, and can explain how this file works. I take responsibility for it.

# Rebuilds docs/Janet_Green_Final_Report.pdf from docs/report.html using Google Chrome.
cd "$(dirname "$0")"
CHROME="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"   # Windows: "C:\Program Files\Google\Chrome\Application\chrome.exe"
"$CHROME" --headless=new --disable-gpu --no-pdf-header-footer --print-to-pdf="Janet_Green_Final_Report.pdf" "file://$PWD/report.html"
echo "Created docs/Janet_Green_Final_Report.pdf"
