#!/bin/bash
# Rebuilds docs/Janet_Green_Final_Report.pdf from docs/report.html using Google Chrome.
cd "$(dirname "$0")"
CHROME="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"   # Windows: "C:\Program Files\Google\Chrome\Application\chrome.exe"
"$CHROME" --headless=new --disable-gpu --no-pdf-header-footer --print-to-pdf="Janet_Green_Final_Report.pdf" "file://$PWD/report.html"
echo "Created docs/Janet_Green_Final_Report.pdf"
