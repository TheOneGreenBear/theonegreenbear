// The languages code samples can be coloured in. Only downloaded on posts that contain code.
import hljs from 'highlight.js/lib/core';
import bash from 'highlight.js/lib/languages/bash';
import css from 'highlight.js/lib/languages/css';
import diff from 'highlight.js/lib/languages/diff';
import ini from 'highlight.js/lib/languages/ini';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import nginx from 'highlight.js/lib/languages/nginx';
import php from 'highlight.js/lib/languages/php';
import sql from 'highlight.js/lib/languages/sql';
import xml from 'highlight.js/lib/languages/xml';
import yaml from 'highlight.js/lib/languages/yaml';

const languages = { bash, css, diff, ini, javascript, json, nginx, php, sql, xml, yaml };

Object.entries(languages).forEach(([name, language]) => hljs.registerLanguage(name, language));
hljs.registerAliases('blade', { languageName: 'xml' });

export default hljs;
