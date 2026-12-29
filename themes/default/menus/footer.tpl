<ul class="footer-menu">
  {{#items}}
  <li class="menu-item {{item.parent}} {{item.active}}">
    <a href="{{item.url}}"{{item.target}}{{item.current}}>
      {{item.label}}
      {{#children}}<span aria-hidden="true">⌄</span>{{/children}}
    </a>
    {{item.children}}
  </li>
  {{/items}}
</ul>
