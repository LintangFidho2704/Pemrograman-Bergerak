@props(['type'=>'submit','variant'=>'primary'])
<button type="{{$type}}" {{$attributes->class(['btn',$variant])}}>{{$slot}}</button>
