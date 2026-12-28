my $old = <<'OLD';
{{note}}</span>
OLD
chop $old;
my $new = <<'NEW';
{{{note}}}</span>
NEW
chop $new;
s/\Q$old\E/$new/ or die "S28 did not match";
