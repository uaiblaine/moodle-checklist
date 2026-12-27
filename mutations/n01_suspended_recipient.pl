my $old = <<'OLD';
$recipients = array_diff_key($recipients, $suspended);
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "N01 did not match";
