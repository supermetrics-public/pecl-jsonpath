#!/bin/bash
phpize
./configure --enable-jsonpath \
	CFLAGS="-fsanitize=address,undefined -fno-sanitize-recover=undefined -fno-omit-frame-pointer -g -O1" \
	LDFLAGS="-fsanitize=address,undefined"
make
