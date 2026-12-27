my $old = <<'OLD';
$groups === -1

OLD
chop $old;
my $new = <<'NEW';
false

NEW
chop $new;
s/\Q$old\E/$new/ or die "N03 did not match";
