#!/bin/bash
# usage: run.sh <commit> <sha256 of all files>; run from the work folder
set -e
W=~/ilbp-places-20261222; cd $W; rm -rf ilbp-img-tmp-*; curl -sL https://codeload.github.com/nicolatrinca-svg/ilbp-img-tmp/tar.gz/$1 | tar xz --wildcards '*/pl/*'
cd ilbp-img-tmp-$1/pl; S=$(cat apply.php pit.json pall.json *.kml | sha256sum | cut -c1-64); [ "$S" = "$2" ] || { echo "checksum differs"; exit 1; }
cp apply.php pit.json pall.json $W/; mkdir -p $W/kml; cp *.kml $W/kml/; cd ~/domains/ilbackpacker.it/public_html
wp eval-file $W/apply.php pit.json; wp eval-file $W/apply.php pall.json
