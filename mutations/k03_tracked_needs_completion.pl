my $old = <<'OLD';
return (bool)$completion->is_enabled();
OLD
chop $old;
my $new = <<'NEW';
return true;
NEW
chop $new;
s/\Q$old\E/$new/ or die "K03 did not match";
