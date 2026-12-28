my $old = <<'OLD';
<label class="mod_checklist-text" for="item{{id}}"><i class="{{attentionicon}}" data-region="attention" aria-hidden="true"></i>{{text}}
OLD
chop $old;
my $new = <<'NEW';
<label class="mod_checklist-text" for="item{{id}}"><i class="{{attentionicon}}" data-region="attention" aria-hidden="true"></i>{{{text}}}
NEW
chop $new;
s/\Q$old\E/$new/ or die "S27 did not match";
