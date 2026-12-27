my $old = <<'OLD';
$lock = $lock || !$shown || in_array($checkid, $disableditems);
OLD
chop $old;
my $new = <<'NEW';
$lock = $lock || in_array($checkid, $disableditems);
NEW
chop $new;
s/\Q$old\E/$new/ or die "T06 did not match";
