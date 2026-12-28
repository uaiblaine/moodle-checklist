my $old = <<'OLD';
<p>{{text}}</p>
OLD
chop $old;
my $new = <<'NEW';
<p>{{{text}}}</p>
NEW
chop $new;
s/\Q$old\E/$new/ or die "S29 did not match";
