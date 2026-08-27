test:
	chmod +x test.sh phpcc.php
	./test.sh

clean:
	rm -f tmp* *~

.PHONY: test clean
