my $old = <<'OLD';
        self::validate_context($context);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "X01 did not match";
