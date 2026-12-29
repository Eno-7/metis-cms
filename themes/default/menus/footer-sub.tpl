<ul class="dropdown-menu">
  {{#items}}
  <li class="{{item.parent}} {{item.active}}">
    <a href="{{item.url}}"{{item.target}}{{item.current}}>{{item.label}}</a>
    {{item.children}}
  </li>
  {{/items}}
</ul>
