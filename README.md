# Anti-Prompt

> Hidden anti-AI instructions for `.docx` — invisible to humans, readable by ChatGPT and similar tools.

**[→ Try online](https://vodeninja.ru/antipromt/)** · no install

---

### How it works

1. **Mark** paragraphs in Word — yellow highlighter or `[[ANTI]]` at the start
2. **Upload** your `.docx`
3. **Download** — marker removed, prompt hidden inside (white text, 2pt smaller)

You choose where protection goes. The rest of the document stays untouched.

---

### CLI

```bash
php index.php document.docx
php index.php document.docx --all -o result.docx
php index.php ./folder --reply "your passphrase phrase"
```

PHP 8.1+ · `zip` extension · no Composer

---

### License

Free for personal and educational use.

Commercial use requires permission → **root@vodeninja.ru** · [LICENSE](LICENSE)
