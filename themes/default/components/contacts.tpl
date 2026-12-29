<div class="contact-list">
  {{#items}}
  <div class="contact-{{item.type}}">
    <strong>{{item.label}}</strong>
    {{#linked}}<a href="{{item.url}}">{{item.value}}</a>{{/linked}}
    {{#plain}}<span>{{item.value}}</span>{{/plain}}
  </div>
  {{/items}}
</div>
