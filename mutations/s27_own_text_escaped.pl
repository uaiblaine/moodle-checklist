my $old = <<'OLD';
<label class="mod_checklist-text" for="item{{id}}">{{text}}</label>
OLD
chop $old;
my $new = <<'NEW';
<label class="mod_checklist-text" for="item{{id}}">{{{text}}}</label>
NEW
chop $new;
s/\Q$old\E/$new/ or die "S27 did not match";
